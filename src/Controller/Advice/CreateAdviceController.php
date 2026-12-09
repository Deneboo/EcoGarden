<?php

namespace App\Controller\Advice;

use App\Entity\Advice;
use App\Services\ValidationErrorService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

final class CreateAdviceController extends AbstractController
{
    #[IsGranted('ROLE_ADMIN', message: 'Accès réservé aux administrateurs.')]
    #[Route('/api/advice', name: 'app_advice_create', methods: ['POST'])]
    public function __invoke(Request $request, SerializerInterface $serializer, EntityManagerInterface $em, TagAwareCacheInterface $cachePool, ValidatorInterface $validator, ValidationErrorService $validationErrorService): JsonResponse
    {
        $advice = $serializer->deserialize($request->getContent(), Advice::class, 'json');

        $errors = $validator->validate($advice, null, ['create']);

        if (count($errors) > 0) {
            return $this->json(
                ['errors' => $validationErrorService->getErrors($errors)],
                Response::HTTP_BAD_REQUEST
            );
        }

        $em->persist($advice);
        $em->flush();

        $cachePool->invalidateTags(['advicesCache']);

        $jsonAdvice = $serializer->serialize($advice, 'json');
        return new JsonResponse($jsonAdvice, Response::HTTP_CREATED, [], true);
    }
}
