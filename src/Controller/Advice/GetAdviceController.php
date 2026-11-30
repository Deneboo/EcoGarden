<?php

namespace App\Controller\Advice;

use App\DTO\Pagination;
use App\Repository\AdviceRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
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
        if (strlen($month) > 2 || !ctype_digit($month)) {
                  return new JsonResponse(['erreur' => 'Mauvais format pour le mois. le mois doit être un nombre à deux chiffres entre 1 et 12.'], Response::HTTP_BAD_REQUEST);
              } else if ((int)$month < 1 || (int)$month > 12) {
                  return new JsonResponse(['erreur' => 'Mois invalide. le mois doit être un nombre entre 01 et 12.'], Response::HTTP_BAD_REQUEST);
              }
        $advices = $repository->findByMonth($month);

        return $this->json($advices);
    }

    #[Route('/api/advice/current-month', name: 'app_advice_current_month', methods: ['GET'])]
    public function getAdviceForCurrentMonth(AdviceRepository $adviceRepository, SerializerInterface $serializer): JsonResponse
    {   
        $currentMonth = date('m');
        $adviceList = $adviceRepository->findByMonth($currentMonth);
        $jsonAdviceList = $serializer->serialize($adviceList, 'json');
      
        return new JsonResponse($jsonAdviceList, Response::HTTP_OK, [], true
        );
    } 
}
