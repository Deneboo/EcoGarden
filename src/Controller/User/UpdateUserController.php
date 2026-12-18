<?php

namespace App\Controller\User;

use App\DTO\PasswordInput;
use App\Entity\User;
use App\Services\ValidationErrorService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class UpdateUserController extends AbstractController
{
    #[IsGranted('ROLE_ADMIN', message: 'Accès réservé aux administrateurs.')]
    #[Route('/api/user/{id}', name: 'app_user_update', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function __invoke(
        Request $request,
        SerializerInterface $serializer,
        User $user,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher,
        ValidatorInterface $validator,
        ValidationErrorService $validationErrorService
    ): JsonResponse {

        $serializer->deserialize(
            $request->getContent(),
            User::class,
            'json',
            [
                'groups' => ['createUser', 'updateUser'],
                'object_to_populate' => $user,
            ]
        );

        $data = json_decode($request->getContent(), true);

        if (
            array_key_exists('postCode', $data)
            && (
                $data['postCode'] === null
                || !is_string($data['postCode'])
                || trim($data['postCode']) === ''
            )
        ) {
            return $this->json(
                ['erreur' => 'Le code postal ne peut pas être vide.'],
                Response::HTTP_BAD_REQUEST
            );
        }

        if (array_key_exists('username', $data)) {
            $existingUser = $em->getRepository(User::class)
            ->findOneBy(['username' => $user->getUsername()]);

            if ($existingUser) {
                return new JsonResponse(
                    ['message' => 'L\'utilisateur existe déjà'],
                    Response::HTTP_CONFLICT
                );
            }
        }

        $passwordInput = $serializer->deserialize(
            $request->getContent(),
            PasswordInput::class,
            'json'
        );

        $userErrors = $validator->validate($user, null, ['update']);
        $passwordErrors = $validator->validate($passwordInput, null, ['update']);

        $errors = new ConstraintViolationList();

        foreach ([$userErrors, $passwordErrors] as $errorList) {
            foreach ($errorList as $error) {
                $errors->add($error);
            }
        }

        if (count($errors) > 0) {
            return $this->json(
                ['errors' => $validationErrorService->getErrors($errors)],
                Response::HTTP_BAD_REQUEST
            );
        }

        // The password is only updated if a new password is provided
        if ($passwordInput->password !== null) {
            $user->setPassword(
                $passwordHasher->hashPassword(
                    $user,
                    $passwordInput->password
                )
            );
        }

        $em->flush();

        return $this->json(
            $user,
            Response::HTTP_OK,
            [],
            ['groups' => 'getUser']
        );
    }
}
