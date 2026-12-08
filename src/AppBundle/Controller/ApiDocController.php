<?php

namespace AppBundle\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\Controller;
use Symfony\Component\HttpFoundation\Response;

class ApiDocController extends Controller
{
    /**
     * @return Response
     */
    public function docAction()
    {
        return $this->render('/Default/apiIntro.html.twig');
    }

    /**
     * @return Response
     */
    public function swaggerAction()
    {
        return $this->render('/Default/apiSwagger.html.twig');
    }

    /**
     * @return Response
     */
    public function openapiAction()
    {
        $specPath = dirname(__DIR__, 3) . '/app/Resources/openapi/api-2.0.yaml';
        if (!is_file($specPath)) {
            throw $this->createNotFoundException('OpenAPI specification not found.');
        }

        $contents = file_get_contents($specPath);
        if ($contents === false) {
            throw $this->createNotFoundException('Unable to read OpenAPI specification.');
        }

        $response = new Response($contents, 200, [
            'Content-Type' => 'application/yaml; charset=UTF-8',
            'Access-Control-Allow-Origin' => '*',
        ]);
        $response->setPublic();

        return $response;
    }
}
