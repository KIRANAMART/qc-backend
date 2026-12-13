<?php

declare(strict_types=1);

/*
 * Transactional outbox (KAN-45). See docs/outbox-and-queues.md.
 */
return [
    // sqs = Amazon SQS (staging/prod, or LocalStack), log = write to the log (local dev without AWS)
    'driver' => env('OUTBOX_DRIVER', 'log'),

    // Rows sent per dispatcher run; the scheduler queues a run every 10 seconds.
    'batch_size' => (int) env('OUTBOX_BATCH_SIZE', 100),

    // model:prune deletes sent rows older than this.
    'prune_after_days' => (int) env('OUTBOX_PRUNE_AFTER_DAYS', 7),

    'sqs' => [
        // Use a FIFO queue (name ends in .fifo) to get SQS deduplication by outbox id.
        'queue_url' => env('OUTBOX_SQS_QUEUE_URL'),
        'region' => env('AWS_DEFAULT_REGION', 'ap-south-1'),
        // Empty = AWS default credentials (IAM role for the pod on EKS). Static keys only for LocalStack.
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        // LocalStack: http://localstack:4566
        'endpoint' => env('OUTBOX_SQS_ENDPOINT'),
    ],
];
