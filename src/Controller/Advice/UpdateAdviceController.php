<?php

namespace App\Controller\Advice;

use App\Entity\Advice;
use App\Repository\AdviceRepository;
use App\Services\ValidationErrorService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

final class UpdateAdviceController extends AbstractController
{
    #[IsGranted('ROLE_ADMIN', message: 'Accès réservé aux administrateurs.')]
    #[Route('/api/advice/{id}', name: 'app_advice_update', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function __invoke(Request $request, int $id, AdviceRepository $adviceRepository, SerializerInterface $serializer, Advice $advice, EntityManagerInterface $em, TagAwareCacheInterface $cachePool, ValidatorInterface $validator, ValidationErrorService $validationErrorService): JsonResponse
    {
        $serializer->deserialize(
            $request->getContent(),
            Advice::class,
            'json',
            ['object_to_populate' => $advice]
        );

        if (empty($advice->getMonths())) {
            return new JsonResponse(
                ['erreur' => 'Vous devez renseigner au moins un mois.'],
                Response::HTTP_BAD_REQUEST
            );
        }

        $errors = $validator->validate($advice, null, ['update']);

        if (count($errors) > 0) {
            return $this->json(
                ['errors' => $validationErrorService->getErrors($errors)],
                Response::HTTP_BAD_REQUEST
            );
        }
        $em->persist($advice);
        $em->flush();

        $cachePool->invalidateTags(['advicesCache']);

        return $this->json($advice, Response::HTTP_OK); 
    } 
}
