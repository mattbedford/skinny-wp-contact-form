<?php

namespace SkinnyContactForm\Form;

/**
 * Keeps bots out without asking people to do anything, and without third parties.
 *
 * When someone starts filling in the form, the browser asks for a challenge: a
 * random text, signed and dated by this site. Before sending, it has to find a
 * number that, hashed together with the challenge, starts with enough zeros.
 * That is quick for one message and expensive for thousands.
 */
class SpamGuard
{
    /** Zero bits the hash must start with. Each extra bit doubles the work. */
    private const DIFFICULTY = 16;

    private const MIN_SECONDS = 3;
    private const MAX_SECONDS = 2 * HOUR_IN_SECONDS;
    private const MESSAGES_PER_HOUR = 5;

    /** @return array{challenge: string, signature: string, difficulty: int, wait: int, expires: int} */
    public function new_challenge(): array
    {
        $challenge = time() . '.' . bin2hex( random_bytes( 16 ) );

        return [
            'challenge'  => $challenge,
            'signature'  => $this->sign( $challenge ),
            'difficulty' => self::DIFFICULTY,
            'wait'       => self::MIN_SECONDS,
            'expires'    => self::MAX_SECONDS,
        ];
    }

    /**
     * Checks a submission and, if it passes, uses its challenge up.
     *
     * @param array<string, mixed> $fields The submitted fields, unslashed.
     * @return string|null What to tell the visitor, or null if all is well.
     */
    public function refuse( array $fields ): ?string
    {
        $challenge = $this->text( $fields, 'challenge' );

        // The hidden field: people never see it, so only a bot fills it in.
        if ( $this->text( $fields, 'extra' ) !== '' || ! $this->is_solved( $challenge, $fields ) ) {
            return 'Non siamo riusciti a verificare il messaggio. Ricarica la pagina e riprova, oppure scrivici via email.';
        }

        // Only the part before the dot: read as a whole, "1797507485.37e40" is a huge number to PHP.
        $age = time() - (int) strtok( $challenge, '.' );

        if ( $age < self::MIN_SECONDS || $age > self::MAX_SECONDS ) {
            return 'Il modulo è scaduto. Ricarica la pagina e riprova.';
        }

        $used = 'skinny_cf_used_' . md5( $challenge );

        if ( get_transient( $used ) !== false ) {
            return 'Questo messaggio è già stato inviato.';
        }

        if ( (int) get_transient( $this->visitor_key() ) >= self::MESSAGES_PER_HOUR ) {
            return 'Hai inviato molti messaggi in poco tempo. Riprova più tardi, oppure scrivici via email.';
        }

        set_transient( $used, 1, self::MAX_SECONDS );

        return null;
    }

    public function count_message(): void
    {
        $key = $this->visitor_key();

        set_transient( $key, (int) get_transient( $key ) + 1, HOUR_IN_SECONDS );
    }

    /** @param array<string, mixed> $fields */
    private function is_solved( string $challenge, array $fields ): bool
    {
        if ( $challenge === '' || ! hash_equals( $this->sign( $challenge ), $this->text( $fields, 'signature' ) ) ) {
            return false;
        }

        $hash = hash( 'sha256', $challenge . ':' . $this->text( $fields, 'solution' ), true );
        $bits = '';

        foreach ( str_split( substr( $hash, 0, (int) ceil( self::DIFFICULTY / 8 ) ) ) as $byte ) {
            $bits .= str_pad( decbin( ord( $byte ) ), 8, '0', STR_PAD_LEFT );
        }

        return strpos( $bits, str_repeat( '0', self::DIFFICULTY ) ) === 0;
    }

    private function sign( string $challenge ): string
    {
        return hash_hmac( 'sha256', 'skinny-cf|' . $challenge, wp_salt( 'nonce' ) );
    }

    /** The visitor's address is only ever stored scrambled, and for an hour. */
    private function visitor_key(): string
    {
        $address = (string) ( $_SERVER['REMOTE_ADDR'] ?? '' );

        return 'skinny_cf_sent_' . substr( hash_hmac( 'sha256', $address, wp_salt( 'nonce' ) ), 0, 32 );
    }

    /** @param array<string, mixed> $fields */
    private function text( array $fields, string $name ): string
    {
        return is_string( $fields[ $name ] ?? null ) ? $fields[ $name ] : '';
    }
}
