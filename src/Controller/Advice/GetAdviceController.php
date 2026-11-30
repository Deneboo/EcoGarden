<?php

namespace App\Controller\Advice;

use App\Repository\AdviceRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;

final class GetAdviceController extends AbstractController
{
    #[Route('/api/advice', name: 'app_advice', methods: ['GET'])]
    public function getAll(AdviceRepository $adviceRepository, SerializerInterface $serializer, Request $request): JsonResponse
    {
        $pageParam = $request->query->get('page');
        $limitParam = $request->query->get('limit');

        if ($pageParam === '') {
            return new JsonResponse(['erreur' => 'Le paramètre page ne peut pas être vide, vous devez spécifier une page.'], Response::HTTP_BAD_REQUEST);
        }

        if ($limitParam === '') {
            return new JsonResponse(['erreur' => 'Le paramètre limit ne peut pas être vide, vous devez spécifier une limite.'], Response::HTTP_BAD_REQUEST);
        }
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 5);

        $advices = $adviceRepository->findAllWithPagination($page, $limit);
        $jsonAdvices = $serializer->serialize($advices, 'json');
        return new JsonResponse($jsonAdvices, Response::HTTP_OK, [], true
        );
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
