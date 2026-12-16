INVITE sip:bob@example.com SIP/2.0
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKr1
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>
Call-ID: rejected@example.com
CSeq: 1 INVITE
Content-Length: 0

SIP/2.0 180 Ringing
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKr1
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>;tag=b1
Call-ID: rejected@example.com
CSeq: 1 INVITE
Content-Length: 0

SIP/2.0 486 Busy Here
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKr1
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>;tag=b1
Call-ID: rejected@example.com
CSeq: 1 INVITE
Content-Length: 0

ACK sip:bob@example.com SIP/2.0
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKr1
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>;tag=b1
Call-ID: rejected@example.com
CSeq: 1 ACK
Content-Length: 0

OPTIONS sip:bob@example.com SIP/2.0
Via: SIP/2.0/UDP old.example.com
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>
Call-ID: old@example.com
CSeq: 7 OPTIONS
Content-Length: 0

SIP/2.0 200 OK
Via: SIP/2.0/UDP old.example.com
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>;tag=b1
Call-ID: old@example.com
CSeq: 7 OPTIONS
Content-Length: 0

REGISTER sip:example.com SIP/2.0
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKg1
From: <sip:alice@example.com>;tag=a1
To: <sip:alice@example.com>
Call-ID: register@example.com
CSeq: 1 REGISTER
Content-Length: 0

REGISTER sip:example.com SIP/2.0
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKg1
From: <sip:alice@example.com>;tag=a1
To: <sip:alice@example.com>
Call-ID: register@example.com
CSeq: 1 REGISTER
Content-Length: 0

SIP/2.0 200 OK
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKzz
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>;tag=b1
Call-ID: orphan@example.com
CSeq: 3 MESSAGE
Content-Length: 0

ACK sip:bob@example.com SIP/2.0
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKyy
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>;tag=b1
Call-ID: stray@example.com
CSeq: 1 ACK
Content-Length: 0

