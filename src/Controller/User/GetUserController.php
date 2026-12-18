<?php

namespace App\Controller\User;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;

final class GetUserController extends AbstractController
{
    #[IsGranted('ROLE_ADMIN', message: 'Accès réservé aux administrateurs.')]
    #[Route('/api/user', name: 'app_user', methods: ['GET'])]
    public function getAll(UserRepository $userRepository, SerializerInterface $serializer): JsonResponse
    {
        $users = $userRepository->findAll();
        $jsonUsers = $serializer->serialize($users, 'json', ['groups' => 'getUser']);
        return new JsonResponse($jsonUsers, Response::HTTP_OK, [], true);
    }

    #[IsGranted('ROLE_ADMIN', message: 'Accès réservé aux administrateurs.')]
    #[Route('/api/user/{id<\d+>}', name: 'app_user_detail', methods: ['GET'])]
    public function getUserById(UserRepository $userRepository, int $id): JsonResponse
    {
        $user = $userRepository->find($id);
        if (!$user) {
            return $this->json(
                ['erreur' => 'L\'utilisateur n\'a pas été trouvé.'],
                Response::HTTP_NOT_FOUND
            );
        }
        return $this->json($user, Response::HTTP_OK, [], ['groups' => 'getUser']);
    }
}

    