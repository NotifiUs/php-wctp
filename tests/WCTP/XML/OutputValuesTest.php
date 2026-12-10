<?php

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use NotifiUs\WCTP\DeliveryPriority;
use NotifiUs\WCTP\XML\MessageReply;
use NotifiUs\WCTP\XML\SubmitClientMessage;
use NotifiUs\WCTP\XML\SubmitRequest;
use NotifiUs\WCTP\XML\VersionQuery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Asserts on the actual attribute values written to the XML, not just their presence.
 */
final class OutputValuesTest extends TestCase
{
    private const CONTROL_XPATH = [
        SubmitRequest::class => '//wctp-SubmitRequest/wctp-SubmitHeader/wctp-MessageControl',
        SubmitClientMessage::class => '//wctp-SubmitClientMessage/wctp-SubmitClientHeader/wctp-ClientMessageControl',
        MessageReply::class => '//wctp-MessageReply/wctp-ResponseHeader/wctp-MessageControl',
    ];

    /** @return array<string, array{class-string}> */
    public static function messageClasses(): array
    {
        return [
            'SubmitRequest' => [SubmitRequest::class],
            'SubmitClientMessage' => [SubmitClientMessage::class],
            'MessageReply' => [MessageReply::class],
        ];
    }

    private function build( string $class, array $options = [], $timestamp = null ): SimpleXMLElement
    {
        $op = new $class();
        $op->senderID( 'sender' )
            ->recipientID( 'recipient' )
            ->payload( 'hello' )
            ->submitTimestamp( $timestamp ?? Carbon::now() )
            ->messageControlOptions( $options );

        if( method_exists( $op, 'messageID' ) ) { $op->messageID( 'msg1' ); }
        if( method_exists( $op, 'responseToMessageID' ) ) { $op->responseToMessageID( 'orig1' ); }

        return $op->xml();
    }

    private function control( SimpleXMLElement $xml, string $class ): SimpleXMLElement
    {
        return $xml->xpath( self::CONTROL_XPATH[$class] )[0];
    }

    #[DataProvider('messageClasses')]
    public function testDeliveryPriorityIsWrittenAsItsValue( string $class ): void
    {
        foreach( [DeliveryPriority::HIGH, DeliveryPriority::NORMAL, DeliveryPriority::LOW] as $priority )
        {
            $xml = $this->build( $class, ['deliveryPriority' => $priority] );
            $this->assertSame( $priority, (string) $this->control( $xml, $class )['deliveryPriority'] );
        }
    }

    #[DataProvider('messageClasses')]
    public function testDeliveryBeforeAndAfterAreUtcWctpFormatted( string $class ): void
    {
        $xml = $this->build( $class, [
            'deliveryBefore' => Carbon::parse( '2026-12-11 08:00:00', 'America/New_York' ),
            'deliveryAfter' => CarbonImmutable::parse( '2026-12-10 20:30:15', 'America/Los_Angeles' ),
        ] );

        $control = $this->control( $xml, $class );
        $this->assertSame( '2026-12-11T13:00:00', (string) $control['deliveryBefore'] );
        $this->assertSame( '2026-12-11T04:30:15', (string) $control['deliveryAfter'] );
    }

    #[DataProvider('messageClasses')]
    public function testCallersTimestampIsNotMutated( string $class ): void
    {
        $timestamp = Carbon::parse( '2026-12-10 09:00:00', 'America/New_York' );
        $this->build( $class, [], $timestamp );

        $this->assertSame( 'America/New_York', $timestamp->tzName );
        $this->assertSame( '2026-12-10 09:00:00', $timestamp->format( 'Y-m-d H:i:s' ) );
    }

    public function testAcceptsCarbonImmutable(): void
    {
        $timestamp = CarbonImmutable::parse( '2026-12-10 09:00:00', 'America/New_York' );

        foreach( [SubmitRequest::class, SubmitClientMessage::class] as $class )
        {
            $xml = $this->build( $class, [], $timestamp );
            $this->assertStringContainsString( 'submitTimestamp="2026-12-10T14:00:00"', $xml->asXML() );
        }

        // MessageReply's header carries responseTimestamp rather than submitTimestamp.
        $reply = ( new MessageReply() )
            ->senderID( 'sender' )
            ->recipientID( 'recipient' )
            ->messageID( 'msg1' )
            ->responseToMessageID( 'orig1' )
            ->payload( 'hello' )
            ->submitTimestamp( $timestamp )
            ->responseTimestamp( $timestamp )
            ->xml();
        $this->assertStringContainsString( 'responseTimestamp="2026-12-10T14:00:00"', $reply->asXML() );
    }

    public function testZeroValuedIdentifiersAreAccepted(): void
    {
        $xml = ( new SubmitRequest() )
            ->senderID( '0' )
            ->recipientID( '0' )
            ->messageID( '0' )
            ->transactionID( '0' )
            ->payload( '0' )
            ->submitTimestamp( Carbon::now() )
            ->xml();

        $control = $xml->xpath( self::CONTROL_XPATH[SubmitRequest::class] )[0];
        $this->assertSame( '0', (string) $control['messageID'] );
        $this->assertSame( '0', (string) $control['transactionID'] );
        $this->assertSame( '0', (string) $xml->xpath( '//wctp-Alphanumeric' )[0] );
    }

    public function testEmptyStringIsStillTreatedAsMissing(): void
    {
        $this->expectException( InvalidArgumentException::class );
        $this->expectExceptionMessage( 'messageID parameter is required' );

        ( new SubmitRequest() )
            ->senderID( 'sender' )
            ->recipientID( 'recipient' )
            ->messageID( '' )
            ->payload( 'hello' )
            ->submitTimestamp( Carbon::now() )
            ->xml();
    }

    public function testVersionQueryDateTimeDoesNotMutateCaller(): void
    {
        $dateTime = Carbon::parse( '2026-12-10 09:00:00', 'America/New_York' );
        $xml = ( new VersionQuery() )->inquirer( 'me' )->dateTime( $dateTime )->xml();

        $this->assertSame( '2026-12-10T14:00:00', (string) $xml->xpath( '//wctp-VersionQuery' )[0]['dateTime'] );
        $this->assertSame( 'America/New_York', $dateTime->tzName );
    }

    public function testDoesNotChangeGlobalLibxmlErrorHandling(): void
    {
        $previous = libxml_use_internal_errors( false );
        $this->build( SubmitRequest::class );
        $this->assertFalse( libxml_use_internal_errors( $previous ) );
    }
}
