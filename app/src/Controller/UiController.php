<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class UiController extends AbstractController
{
    #[Route('/ui/products', name: 'ui_products', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('ui/products.html.twig');
    }
}
