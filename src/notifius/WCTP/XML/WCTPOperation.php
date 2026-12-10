<?php

    namespace NotifiUs\WCTP\XML;

    use SimpleXMLElement;
    use Carbon\CarbonInterface;
    use InvalidArgumentException;

    abstract class WCTPOperation
    {
        protected $token;
        protected $xml_template;

        public function __construct( $token = null )
        {
            $this->token = $token;
            $this->xml_template = '<?xml version="1.0" encoding="UTF-8" ?><!DOCTYPE wctp-Operation SYSTEM "https://www.wctp.org/release/wctp-dtd-v1r3.dtd"><wctp-Operation wctpVersion="WCTP-DTD-V1R3"></wctp-Operation>';

            if( ! is_null( $this->token ) && ( strlen( $this->token ) < 1 || strlen( $this->token ) > 16 ) )
            {
                throw new InvalidArgumentException('Token must be between 1 - 16 characters in length');
            }
        }

        abstract public function xml(): SimpleXMLElement;

        /**
         * Format a timestamp as WCTP expects (UTC, Y-m-d\TH:i:s) without
         * modifying the caller's instance.
         */
        protected function formatTimestamp( CarbonInterface $timestamp ): string
        {
            return $timestamp->toImmutable()->utc()->format( 'Y-m-d\TH:i:s' );
        }

        /**
         * True for null or empty string. Unlike a falsy check, "0" and 0 are
         * treated as present values.
         */
        protected function isBlank( mixed $value ): bool
        {
            return $value === null || $value === '';
        }

    }