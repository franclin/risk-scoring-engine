<?php
// src/Controller/TransactionController.php

namespace App\Controller;

use App\Entity\AuditLog;
use App\Entity\Transaction;
use App\Message\ScoreTransactionMessage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Annotation\Route;

class TransactionController extends AbstractController
{
    #[Route('/api/transactions', name: 'submit_transaction', methods: ['POST'])]
    public function submit(
        Request $request,
        EntityManagerInterface $entityManager,
        MessageBusInterface $bus
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);
        
        // Validate required fields
        if (!$data || !isset($data['amount'], $data['currency'], $data['email'], $data['ip_address'])) {
            return $this->json([
                'error' => 'Missing required fields. Required: amount, currency, email, ip_address'
            ], Response::HTTP_BAD_REQUEST);
        }
        
        // Get idempotency key from header
        $idempotencyKey = $request->headers->get('Idempotency-Key');
        if (!$idempotencyKey) {
            return $this->json([
                'error' => 'Idempotency-Key header is required'
            ], Response::HTTP_BAD_REQUEST);
        }
        
        // Check if already processed
        $existingTransaction = $entityManager
            ->getRepository(Transaction::class)
            ->findOneBy(['idempotencyKey' => $idempotencyKey]);
        
        if ($existingTransaction) {
            return $this->json([
                'transaction_uuid' => $existingTransaction->getUuid(),
                'status' => $existingTransaction->getStatus(),
                'risk_score' => $existingTransaction->getRiskScore(),
                'message' => 'Transaction already processed (idempotent response)'
            ]);
        }
        
        // Create new transaction
        $transaction = new Transaction();
        $transaction->setIdempotencyKey($idempotencyKey);
        $transaction->setAmount($data['amount']);
        $transaction->setCurrency($data['currency']);
        $transaction->setEmail($data['email']);
        $transaction->setIpAddress($data['ip_address']);
        
        // Optional fields
        if (isset($data['device_fingerprint'])) {
            $transaction->setDeviceFingerprint($data['device_fingerprint']);
        }
        
        $entityManager->persist($transaction);
        
        // Create audit log
        $auditLog = new AuditLog();
        $auditLog->setTransactionUuid($transaction->getUuid());
        $auditLog->setRiskAction('transaction_received');
        $auditLog->setPayload([
            'amount' => $transaction->getAmount(),
            'currency' => $transaction->getCurrency(),
            'email' => $transaction->getEmail()
        ]);
        $auditLog->setStatus('pending');
        $auditLog->setCreatedAt(new \DateTimeImmutable());
        
        $entityManager->persist($auditLog);
        $entityManager->flush();
        
        // Dispatch async job
        $bus->dispatch(new ScoreTransactionMessage($transaction->getUuid()));
        
        return $this->json([
            'transaction_uuid' => $transaction->getUuid(),
            'status' => 'pending',
            'message' => 'Transaction submitted for risk scoring'
        ], Response::HTTP_ACCEPTED);
    }
    
    #[Route('/api/transactions/{uuid}', name: 'get_transaction', methods: ['GET'])]
    public function getTransaction(string $uuid, EntityManagerInterface $entityManager): JsonResponse
    {
        $transaction = $entityManager
            ->getRepository(Transaction::class)
            ->findOneBy(['uuid' => $uuid]);
        
        if (!$transaction) {
            return $this->json([
                'error' => 'Transaction not found'
            ], Response::HTTP_NOT_FOUND);
        }
        
        return $this->json([
            'uuid' => $transaction->getUuid(),
            'amount' => $transaction->getAmount(),
            'currency' => $transaction->getCurrency(),
            'email' => $transaction->getEmail(),
            'ip_address' => $transaction->getIpAddress(),
            'status' => $transaction->getStatus(),
            'risk_score' => $transaction->getRiskScore(),
            'risk_level' => $transaction->getRiskLevel(),
            'created_at' => $transaction->getCreatedAt()->format('c'),
            'processed_at' => $transaction->getProcessedAt()?->format('c')
        ]);
    }
}