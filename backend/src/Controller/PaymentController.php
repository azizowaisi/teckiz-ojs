<?php

namespace App\Controller;

use App\Entity\Payment;
use App\Entity\Subscription;
use App\Repository\PaymentRepository;
use App\Repository\SubscriptionRepository;
use App\Service\Payment\PayPalService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/payment', name: 'api_payment_')]
class PaymentController extends AbstractController
{
    public function __construct(
        private PayPalService $paypalService,
        private PaymentRepository $paymentRepository,
        private SubscriptionRepository $subscriptionRepository,
        private EntityManagerInterface $entityManager
    ) {
    }

    #[Route('/create', name: 'create', methods: ['POST'])]
    public function createPayment(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $data = json_decode($request->getContent(), true);
        $user = $this->getUser();

        if (!$user) {
            return new JsonResponse([
                'success' => false,
                'message' => 'User not authenticated'
            ], Response::HTTP_UNAUTHORIZED);
        }

        $payment = new Payment();
        $payment->setPaymentType($data['payment_type'] ?? 'other');
        $payment->setStatus('pending');
        $payment->setMethod('paypal');
        $payment->setAmount($data['amount'] ?? '0.00');
        $payment->setCurrency($data['currency'] ?? 'USD');
        $payment->setCompany($user->getCompany());
        $payment->setUser($user);

        $this->entityManager->persist($payment);
        $this->entityManager->flush();

        $result = $this->paypalService->createPayment($payment);

        if ($result['success']) {
            $payment->setTransactionId($result['payment_id'] ?? null);
            $this->entityManager->flush();

            return new JsonResponse([
                'success' => true,
                'payment_id' => $payment->getId(),
                'approval_url' => $result['approval_url'],
                'message' => 'Payment created successfully'
            ]);
        }

        return new JsonResponse($result, Response::HTTP_BAD_REQUEST);
    }

    #[Route('/execute', name: 'execute', methods: ['POST'])]
    public function executePayment(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $data = json_decode($request->getContent(), true);
        $paymentId = $data['payment_id'] ?? null;
        $payerId = $data['payer_id'] ?? null;

        if (!$paymentId || !$payerId) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Missing payment_id or payer_id'
            ], Response::HTTP_BAD_REQUEST);
        }

        $payment = $this->paymentRepository->find($paymentId);
        if (!$payment) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Payment not found'
            ], Response::HTTP_NOT_FOUND);
        }

        $result = $this->paypalService->executePayment($payment->getTransactionId() ?? '', $payerId);

        if ($result['success']) {
            $payment->setStatus('completed');
            $payment->setTransactionId($result['transaction_id'] ?? $payment->getTransactionId());
            $this->entityManager->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'Payment executed successfully'
            ]);
        }

        $payment->setStatus('failed');
        $this->entityManager->flush();

        return new JsonResponse($result, Response::HTTP_BAD_REQUEST);
    }

    #[Route('/{id}/status', name: 'status', methods: ['GET'])]
    public function getPaymentStatus(string $id): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $payment = $this->paymentRepository->find($id);
        if (!$payment) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Payment not found'
            ], Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse([
            'success' => true,
            'payment' => [
                'id' => $payment->getId(),
                'status' => $payment->getStatus(),
                'amount' => $payment->getAmount(),
                'currency' => $payment->getCurrency(),
                'transaction_id' => $payment->getTransactionId(),
            ]
        ]);
    }

    #[Route('/{id}/refund', name: 'refund', methods: ['POST'])]
    public function refundPayment(string $id, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_JOURNAL_MANAGER');

        $payment = $this->paymentRepository->find($id);
        if (!$payment) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Payment not found'
            ], Response::HTTP_NOT_FOUND);
        }

        if (!$payment->getTransactionId()) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Payment has no transaction ID'
            ], Response::HTTP_BAD_REQUEST);
        }

        $data = json_decode($request->getContent(), true);
        $amount = $data['amount'] ?? null;

        $result = $this->paypalService->refundPayment($payment->getTransactionId(), $amount);

        if ($result['success']) {
            $payment->setStatus('refunded');
            $this->entityManager->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'Refund processed successfully'
            ]);
        }

        return new JsonResponse($result, Response::HTTP_BAD_REQUEST);
    }
}

