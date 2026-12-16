INVITE sip:bob@example.com SIP/2.0
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKa1
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>
Call-ID: proxy@example.com
CSeq: 1 INVITE
Content-Length: 0

INVITE sip:bob@bob.example.com SIP/2.0
Via: SIP/2.0/UDP proxy.example.com;branch=z9hG4bKp1
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKa1
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>
Call-ID: proxy@example.com
CSeq: 1 INVITE
Content-Length: 0

SIP/2.0 180 Ringing
Via: SIP/2.0/UDP proxy.example.com;branch=z9hG4bKp1
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKa1
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>;tag=b1
Call-ID: proxy@example.com
CSeq: 1 INVITE
Content-Length: 0

SIP/2.0 180 Ringing
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKa1
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>;tag=b1
Call-ID: proxy@example.com
CSeq: 1 INVITE
Content-Length: 0

SIP/2.0 200 OK
Via: SIP/2.0/UDP proxy.example.com;branch=z9hG4bKp1
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKa1
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>;tag=b1
Call-ID: proxy@example.com
CSeq: 1 INVITE
Content-Length: 0

SIP/2.0 200 OK
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKa1
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>;tag=b1
Call-ID: proxy@example.com
CSeq: 1 INVITE
Content-Length: 0

ACK sip:bob@bob.example.com SIP/2.0
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKa2
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>;tag=b1
Call-ID: proxy@example.com
CSeq: 1 ACK
Content-Length: 0

BYE sip:bob@bob.example.com SIP/2.0
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKa3
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>;tag=b1
Call-ID: proxy@example.com
CSeq: 2 BYE
Content-Length: 0

BYE sip:bob@bob.example.com SIP/2.0
Via: SIP/2.0/UDP proxy.example.com;branch=z9hG4bKp3
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKa3
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>;tag=b1
Call-ID: proxy@example.com
CSeq: 2 BYE
Content-Length: 0

SIP/2.0 200 OK
Via: SIP/2.0/UDP proxy.example.com;branch=z9hG4bKp3
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKa3
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>;tag=b1
Call-ID: proxy@example.com
CSeq: 2 BYE
Content-Length: 0

SIP/2.0 200 OK
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKa3
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>;tag=b1
Call-ID: proxy@example.com
CSeq: 2 BYE
Content-Length: 0

