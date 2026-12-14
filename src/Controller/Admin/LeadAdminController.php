<?php

namespace App\Controller\Admin;

use App\Entity\Lead;
use App\Form\LeadAdminType;
use App\Repository\LeadRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class LeadAdminController extends AbstractController
{
    #[Route('', name: 'admin_leads', methods: ['GET'])]
    public function index(Request $request, LeadRepository $leads): Response
    {
        $q = $request->query->getString('q');
        $status = $request->query->getString('status') ?: null;

        return $this->render('admin/leads/index.html.twig', [
            'result' => $leads->page($q, $status, $request->query->getInt('page', 1)),
            'counts' => $leads->countByStatus(),
            'q' => $q,
            'status' => $status,
            'statuses' => Lead::STATUSES,
        ]);
    }

    #[Route('/leads/{id}', name: 'admin_lead_show', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function show(Lead $lead, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(LeadAdminType::class, $lead);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $lead->touch();
            $em->flush();
            $this->addFlash('ok', 'Saved.');

            return $this->redirectToRoute('admin_lead_show', ['id' => $lead->getId()]);
        }

        return $this->render('admin/leads/show.html.twig', ['lead' => $lead, 'form' => $form]);
    }

    #[Route('/leads/{id}/delete', name: 'admin_lead_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Lead $lead, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete-lead-'.$lead->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid token.');
        }
        $em->remove($lead);
        $em->flush();
        $this->addFlash('ok', 'Contact deleted.');

        return $this->redirectToRoute('admin_leads');
    }

    #[Route('/export.csv', name: 'admin_leads_export', methods: ['GET'])]
    public function export(Request $request, LeadRepository $leads): StreamedResponse
    {
        $q = $request->query->getString('q');
        $status = $request->query->getString('status') ?: null;
        $query = $leads->filtered($q, $status)->getQuery();

        $response = new StreamedResponse(static function () use ($query): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows accents correctly
            fputcsv($out, ['ID', 'Date', 'Type', 'Name', 'Email', 'Company', 'Team size', 'Problem area', 'Message', 'Source', 'Status', 'Notes'], escape: '');
            // Stop spreadsheet apps from running cell contents as formulas.
            $safe = static fn (?string $v): string => ($v = (string) $v) !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$v : $v;
            foreach ($query->toIterable() as $l) {
                /** @var Lead $l */
                fputcsv($out, array_map($safe, [
                    (string) $l->getId(), $l->getCreatedAt()->format('Y-m-d H:i'), $l->getIntentLabel(), $l->getName(), $l->getEmail(),
                    $l->getCompany(), $l->getSize(), $l->getArea(), $l->getMessage(), $l->getSource(), $l->getStatusLabel(), $l->getNotes(),
                ]), escape: '');
            }
            fclose($out);
        });
        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="clearwork-contacts-'.date('Y-m-d').'.csv"');

        return $response;
    }
}
