<?php

    namespace NotifiUs\WCTP\XML;

    use Carbon\CarbonInterface;
    use SimpleXMLElement;
    use InvalidArgumentException;

    class VersionQuery extends WCTPOperation
    {
        protected $inquirer;
        protected $dateTime;

        public function inquirer( $inquirer )
        {
            $this->inquirer = $inquirer;
            return $this;
        }

        public function dateTime( CarbonInterface $dateTime )
        {
            $this->dateTime = $dateTime;
            return $this;
        }

        public function xml(): SimpleXMLElement
        {
            $this->validate();

            $xml = new SimpleXMLElement( $this->xml_template );

            if( ! is_null( $this->token ) )
            {
                $xml->addAttribute('wctpToken', $this->token );
            }

            $vq = $xml->addChild( 'wctp-VersionQuery' );
            $vq->addAttribute( 'inquirer', $this->inquirer );

            if( ! is_null( $this->dateTime ) )
            {
                $vq->addAttribute('dateTime', $this->formatTimestamp( $this->dateTime ) );
            }


            return  $xml;

        }

        private function validate()
        {
            $msg = '';

            if( ! isset( $this->inquirer ) )
            {
                $msg = 'inquirer parameter is required';
            }
            elseif( strlen( $this->inquirer ) < 1 || strlen( $this->inquirer ) > 128 )
            {
                $msg = 'inquirer must be between 1 - 128 characters in length';
            }

            if( strlen( $msg ) )
            {
                throw new InvalidArgumentException( $msg );
            }

        }
    }