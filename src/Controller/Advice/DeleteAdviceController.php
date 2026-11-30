<?php

namespace App\Controller\Advice;

use App\Entity\Advice;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class DeleteAdviceController extends AbstractController
{
    #[IsGranted('ROLE_ADMIN')]
    #[Route('/api/advice/{id}/delete', name: 'app_advice_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function __invoke(int $id, EntityManagerInterface $em): JsonResponse
    {
        $advice = $em->getRepository(Advice::class)->find($id);
        if (!$advice) {
            return new JsonResponse(['error' => 'Avis non trouvé.'], Response::HTTP_NOT_FOUND);
        };
        $em->remove($advice);
        $em->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    } 
}
