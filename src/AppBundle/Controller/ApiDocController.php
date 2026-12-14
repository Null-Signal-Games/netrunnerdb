<?php

namespace AppBundle\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

class ApiDocController extends AbstractController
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
        $isDev = $this->getParameter('kernel.environment') === 'dev';
        return $this->render('/Default/apiSwagger.html.twig', [
            'oauth_client_id' => $isDev ? $this->getParameter('oauth_test_client_id') : null,
            'oauth_client_secret' => $isDev ? $this->getParameter('oauth_test_client_secret') : null,
        ]);
    }

    /**
     * @return Response
     */
    public function oauth2RedirectAction() {
        return $this->render('/Default/apiSwaggerOauth2Redirect.html.twig');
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
