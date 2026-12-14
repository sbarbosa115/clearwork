<?php

namespace App\Controller;

use App\Entity\Lead;
use App\Service\LeadNotifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Receives the landing page form (public/index.html posts here).
 * Answers JSON when the page sends it with fetch, and redirects to
 * /thanks.html for a plain form post with JavaScript off.
 */
class LeadController extends AbstractController
{
    private const SIZES = ['1 to 10', '11 to 50', '51 to 200', '201 to 500', '500+'];
    private const AREAS = ['Manual data entry', 'Customer support', 'Disconnected tools', 'Documents and paperwork', 'Reporting', 'Internal knowledge', 'Not sure yet'];

    #[Route('/lead', name: 'lead_submit', methods: ['POST'])]
    public function submit(
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator,
        LeadNotifier $notifier,
        #[Autowire(service: 'limiter.lead_submit')] RateLimiterFactory $leadSubmitLimiter,
    ): Response {
        $wantsJson = str_contains((string) $request->headers->get('Accept'), 'application/json');
        $p = $request->request;

        // Only accept posts from our own pages.
        $origin = $request->headers->get('Origin');
        if ($origin !== null && parse_url($origin, PHP_URL_HOST) !== $request->getHost()) {
            return $this->reply($wantsJson, false, 'Invalid request.', 403);
        }

        // Honeypot: real visitors never fill this hidden field. Pretend success.
        if (trim((string) $p->get('bot-field', '')) !== '') {
            return $this->reply($wantsJson, true);
        }

        if (!$leadSubmitLimiter->create($request->getClientIp() ?? 'unknown')->consume()->isAccepted()) {
            return $this->reply($wantsJson, false, 'Too many requests. Please try again in a few minutes.', 429);
        }

        $str = static fn (string $k, int $max): ?string => ($v = trim(mb_substr((string) $p->get($k, ''), 0, $max))) === '' ? null : $v;

        $lead = (new Lead())
            ->setIntent($p->get('intent') === 'waitlist' ? 'waitlist' : 'call')
            ->setName((string) $str('name', 120))
            ->setEmail((string) $str('email', 180))
            ->setCompany($str('company', 160))
            ->setSize(in_array($p->get('size'), self::SIZES, true) ? $p->get('size') : null)
            ->setArea(in_array($p->get('area'), self::AREAS, true) ? $p->get('area') : null)
            ->setMessage($str('message', 5000))
            ->setSource($str('source', 40))
            ->setIp($request->getClientIp());

        $errors = $validator->validate($lead);
        if (count($errors) > 0) {
            return $this->reply($wantsJson, false, (string) $errors[0]->getMessage(), 422);
        }

        $em->persist($lead);
        $em->flush();
        $notifier->notify($lead);

        return $this->reply($wantsJson, true);
    }

    private function reply(bool $json, bool $ok, ?string $error = null, int $status = 200): Response
    {
        if ($json) {
            return new JsonResponse($ok ? ['ok' => true] : ['ok' => false, 'error' => $error], $status);
        }
        if ($ok) {
            return $this->redirect('/thanks.html', 303);
        }

        return new Response(htmlspecialchars((string) $error).' <a href="/#contact">Go back</a>', $status);
    }
}
