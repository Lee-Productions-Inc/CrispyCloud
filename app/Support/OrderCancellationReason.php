<?php

namespace App\Support;

final class OrderCancellationReason
{
    public const OPTIONS = [
        'changed_mind' => 'Changed my mind',
        'wrong_item' => 'Ordered the wrong item',
        'delivery_details' => 'Incorrect delivery details',
        'waiting_time' => 'Waiting time is too long',
        'duplicate' => 'Accidental or duplicate order',
        'other' => 'Other',
    ];
}
