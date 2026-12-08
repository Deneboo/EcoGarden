<?php

namespace App\Controller\User;

use App\DTO\PasswordInput;
use App\Entity\User;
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
    #[Route('/api/user/{id}', name: 'app_user_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function __invoke(
        Request $request,
        SerializerInterface $serializer,
        User $user,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher,
        ValidatorInterface $validator
    ): JsonResponse {

        $serializer->deserialize(
            $request->getContent(),
            User::class,
            'json',
            ['object_to_populate' => $user]
        );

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
            $errorMessages = [];

            foreach ($errors as $error) {
                $errorMessages[] = [
                    'field' => $error->getPropertyPath(),
                    'message' => $error->getMessage(),
                ];
            }

            return $this->json(
                ['errors' => $errorMessages],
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
