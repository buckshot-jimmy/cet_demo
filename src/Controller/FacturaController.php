<?php

namespace App\Controller;

use App\Entity\Factura;
use App\Message\SendInvoiceEmail;
use App\PDF\Service\PdfService;
use App\Services\AdminService;
use App\Services\ConsultatieService;
use App\Services\FacturaService;
use App\Services\FilterBuilder;
use App\Services\PacientService;
use App\Services\ResponseHelper;
use App\Validator\FacturaConstraints;
use Mpdf\Output\Destination;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class FacturaController extends AbstractController
{
    public function __construct(
        private AuthorizationCheckerInterface $authorizationChecker,
        private FacturaService $facturaService,
        private AdminService $adminService,
        private ValidatorInterface $validator,
        private FacturaConstraints $constraint,
        private PdfService $pdfService,
        private FilterBuilder $filterBuilder,
        private ResponseHelper $responseHelper,
        private PacientService $pacientService,
    ) {
    }

    #[Route('/facturi', name: 'facturi', methods: ['GET'])]
    public function facturi()
    {
        if (!$this->authorizationChecker->isGranted('VIEW', new Factura())) {
            throw new AccessDeniedException();
        }

        return $this->render('@templates/facturi.html.twig');
    }

    #[Route('/list', name: 'list', methods: ['GET'])]
    public function list(Request $request): Response
    {
        $filter = $this->filterBuilder->buildFilter($request);

        $facturi = $this->facturaService->getAllFacturiByFilter($filter);

        return $this->responseHelper->success([
            'data' => $facturi['facturi'],
            'recordsTotal' => intval($facturi['total']),
            'recordsFiltered' => intval($facturi['total']),
        ]);
    }

    #[Route('/facturi/salveaza_factura', name: 'salveaza_factura', methods: ['POST'])]
    public function salveazaFactura(Request $request): Response
    {
        if (!$this->authorizationChecker->isGranted('ADD', new Factura())) {
            throw new AccessDeniedException();
        }

        parse_str($request->request->get('form'), $formData);

        $invoice = $this->facturaService->prepareInvoice($formData);

        $errors = $this->validator->validate($invoice, $this->constraint);

        if (count($errors)) {
            $messages = $this->adminService->buildValidationErrors($errors);

            return $this->responseHelper->fail($messages);
        }

        $this->facturaService->saveInvoice($invoice);

        return $this->responseHelper->success();
    }

    #[Route('/facturi/pdf_factura', name: 'pdf_factura', methods: ['POST'])]
    public function pdf(Request $request): JsonResponse
    {
        $this->pdfService->printToPdf($request->request->get('factura_id'), 'factura.html.twig');

        return $this->responseHelper->success();
    }

    #[Route('/facturi/trimite_email_factura', name: 'trimite_email_factura', methods: ['POST'])]
    public function trimiteEmailFactura(Request $request, MessageBusInterface $messageBus): Response
    {
        $invoiceId = $request->request->get('id');

        $pdf = $this->pdfService->printToPdf(
            $invoiceId,
            'factura.html.twig',
            ['destination' => Destination::STRING_RETURN]
        );

        $messageBus->dispatch(
            new SendInvoiceEmail($invoiceId, $pdf, $request->request->get('email'))
        );

        return $this->responseHelper->success([], 'Email sent');
    }

    #[Route('/storneaza_factura', name: 'storneaza_factura', methods: ['POST'])]
    public function storneaza(Request $request): JsonResponse
    {
        if (!$this->authorizationChecker->isGranted('ADD', new Factura())) {
            throw new AccessDeniedException();
        }

        $factura = $this->facturaService->getInvoiceById($request->request->get('factura_id'));

        if ($factura->getStornare() instanceof Factura) {
            return $this->responseHelper->fail('. Invoice already credited');
        }

        $this->facturaService->reverseInvoice($factura);

        return $this->responseHelper->success();
    }

    #[Route('/facturi/consultatii_nefacturate', name: 'consultatii_nefacturate', methods: ['GET'])]
    public function consultatiiNefacturate()
    {
        if (!$this->authorizationChecker->isGranted('VIEW', new Factura())) {
            throw new AccessDeniedException();
        }

        return $this->render('@templates/consultatii_nefacturate.html.twig');
    }

    #[Route('/facturi/consultatii_nefacturate_list', name: 'consultatii_nefacturate_list', methods: ['GET'])]
    public function consultatiiNefacturateList(Request $request)
    {
        if (!$this->authorizationChecker->isGranted('VIEW', new Factura())) {
            throw new AccessDeniedException();
        }

        $filter = $this->filterBuilder->buildFilter($request);

        $data = $this->pacientService->getPacientiConsultatiiNefacturate($filter);

        return $this->responseHelper->success([
            'data' => $data['pacienti'] ?? [],
            'recordsTotal' => intval($data['total']),
            'recordsFiltered' => intval($data['total']),
        ]);
    }

    #[Route('/facturi/consultatii_nefacturate_pacient', name: 'consultatii_nefacturate_pacient', methods: ['GET'])]
    public function consultatiiNefacturatePacient(Request $request, ConsultatieService $consultatieService): Response
    {
        $serviciiPacient = $consultatieService
            ->getConsultatiiNefacturatePacient($request->query->get('pacient_id'));

        return $this->responseHelper->success([
            'serviciiPacient' => $serviciiPacient,
        ]);
    }
}
