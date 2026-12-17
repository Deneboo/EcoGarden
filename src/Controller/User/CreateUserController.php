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
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Serializer\Exception\ExtraAttributesException;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class CreateUserController extends AbstractController
{
    #[Route('/api/user/create', name: 'app_user_create', methods: ['POST'])]
    public function __invoke(
        Request $request, 
        SerializerInterface $serializer, EntityManagerInterface $em, 
        UserPasswordHasherInterface $passwordHasher, 
        UrlGeneratorInterface $urlGenerator, 
        ValidatorInterface $validator,
        ValidationErrorService $validationErrorService
    ): JsonResponse
    {
        try {
            $user = $serializer->deserialize(
                $request->getContent(),
                User::class,
                'json',
                [
                    'groups' => ['createUser'],
                    'allow_extra_attributes' => false,
                ]
            );
        } catch (ExtraAttributesException $e) {
            return new JsonResponse(
                ['message' => 'Seuls les champs username, password et postCode sont autorisés.'],
                Response::HTTP_BAD_REQUEST
            );
        }

       $passwordInput = $serializer->deserialize(
            $request->getContent(),
            PasswordInput::class,
            'json'
        );
       $existingUser = $em->getRepository(User::class)
            ->findOneBy(['username' => $user->getUsername()]);

        if ($existingUser) {
            return new JsonResponse(
                ['message' => 'Username already exists'],
                Response::HTTP_CONFLICT
            );
        }

        $userErrors = $validator->validate($user, null, ['create']);
        $passwordErrors = $validator->validate($passwordInput, null, ['create']);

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

        $user->setRoles(['ROLE_USER']);

        $user->setPassword(
            $passwordHasher->hashPassword($user, $passwordInput->password)
        );
        $em->persist($user);
        $em->flush();
        $jsonUser = $serializer->serialize($user, 'json', ['groups' => 'getUser']);
        
        $location = $urlGenerator->generate('app_user_detail', ['id' => $user->getId()], UrlGeneratorInterface::ABSOLUTE_URL);

        return new JsonResponse($jsonUser, Response::HTTP_CREATED, ["Location" => $location], true);
    }
}
