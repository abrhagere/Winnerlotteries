<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Tells a ticket holder, in the app and by SMS, when a ticket is ready or wins.
 */
final class TicketAlerts
{
    private Notices $notices;

    public function __construct()
    {
        $this->notices = new Notices();
    }

    /**
     * @param array<string, mixed> $ticket
     */
    public function ready(array $ticket, bool $sms = true): string
    {
        $ticketId = (int) ($ticket['id'] ?? 0);

        if ($ticketId < 1 || $this->notices->hasReady($ticketId)) {
            return 'skipped';
        }

        $label = ticket_no((string) ($ticket['number'] ?? ''));
        $phone = Customers::canonical((string) ($ticket['buyer_phone'] ?? '')) ?? '';

        $notice = $this->notices->add([
            'customer_id' => (int) ($ticket['customer_id'] ?? 0),
            'phone'       => $phone,
            'kind'        => 'ready',
            'ticket_id'   => $ticketId,
            'title'       => $label . ' is ready',
            'body'        => 'Your ticket ' . $label . ' is ready. Open it from My tickets.',
            'href'        => 'numbers/' . $ticketId . '/ticket',
        ]);

        return $this->deliver($notice, $phone, 'Winner Lottery: ticket ' . $label . ' is ready.', $sms);
    }

    /**
     * @param array<string, mixed> $winner
     */
    public function won(array $winner, bool $sms = true): string
    {
        $winnerId = (int) ($winner['id'] ?? 0);

        if ($winnerId < 1 || $this->notices->hasWin($winnerId)) {
            return 'skipped';
        }

        $ticket = service('numberShop')->buyerTicket((string) ($winner['number'] ?? ''));

        if ($ticket === null) {
            return 'none';
        }

        $label = ticket_no((string) $ticket['number']);
        $prize = etb((int) ($winner['prize'] ?? $ticket['prize'] ?? 0));
        $phone = Customers::canonical((string) ($ticket['buyer_phone'] ?? '')) ?? '';

        $notice = $this->notices->add([
            'customer_id' => (int) ($ticket['customer_id'] ?? 0),
            'phone'       => $phone,
            'kind'        => 'win',
            'ticket_id'   => (int) $ticket['id'],
            'winner_id'   => $winnerId,
            'title'       => $label . ' won',
            'body'        => 'Your ticket ' . $label . ' won ' . $prize . '.',
            'href'        => 'numbers/' . (int) $ticket['id'] . '/ticket',
        ]);

        return $this->deliver(
            $notice,
            $phone,
            'Winner Lottery: ticket ' . $label . ' won ' . $prize . '.',
            $sms
        );
    }

    /**
     * @param array<string, mixed> $notice
     */
    private function deliver(array $notice, string $phone, string $text, bool $sms): string
    {
        if ($phone === '') {
            return 'no-phone';
        }

        if (! $sms) {
            return 'saved';
        }

        $sent = service('smsEthiopia')->send($phone, $text);
        $ok   = $sent === true;
        $this->notices->markSms((int) $notice['id'], $ok);

        return $ok ? 'sent' : 'sms-failed';
    }
}
