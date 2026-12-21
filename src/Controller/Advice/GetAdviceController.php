<?php

namespace App\Controller\Advice;

use App\DTO\Pagination;
use App\Repository\AdviceRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

final class GetAdviceController extends AbstractController
{
    #[Route('/api/advice', name: 'app_advice', methods: ['GET'])]
    public function getAll(
        AdviceRepository $adviceRepository,
        TagAwareCacheInterface $cachePool,
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)]
        Pagination $pagination = new Pagination(),
    ): JsonResponse 
    {
        $idCache = sprintf('getAll-%d-%d', $pagination->page, $pagination->limit);

        $advices = $cachePool->get($idCache, function (ItemInterface $item) use ($adviceRepository, $pagination) {
            $item->tag('advicesCache');

            return $adviceRepository->findAllWithPagination(
                $pagination->page,
                $pagination->limit
            );
        });

        return $this->json($advices, Response::HTTP_OK);
    }

    #[Route('/api/advice/month/{month}', methods: ['GET'])]
    public function getByMonth(string $month,AdviceRepository $repository): JsonResponse 
    {
        if ($month === 'current') {
            $month = date('n'); // 1 à 12, sans zéro initial
        } elseif (!preg_match('/^(?:[1-9]|1[0-2])$/', $month)) {
            return new JsonResponse(
                ['erreur' => 'Le mois doit être un entier compris entre 1 et 12, sans zéro initial.'],
                Response::HTTP_BAD_REQUEST
            );
        }

        $advices = $repository->findByMonth($month);

        return $this->json($advices);
    }
}
