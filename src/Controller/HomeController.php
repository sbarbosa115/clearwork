<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The landing page is a static file. Apache serves it directly; this route
 * is a fallback for servers that send "/" to Symfony instead.
 */
class HomeController
{
    #[Route('/', name: 'home', methods: ['GET', 'HEAD'])]
    public function __invoke(): BinaryFileResponse
    {
        return new BinaryFileResponse(\dirname(__DIR__, 2).'/public/index.html', 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }
}
