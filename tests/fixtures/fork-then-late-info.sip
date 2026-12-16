INVITE sip:bob@example.com SIP/2.0
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKf1
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>
Call-ID: fork@example.com
CSeq: 1 INVITE
Content-Length: 0

SIP/2.0 180 Ringing
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKf1
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>;tag=b1
Call-ID: fork@example.com
CSeq: 1 INVITE
Content-Length: 0

SIP/2.0 183 Session Progress
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKf1
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>;tag=b2
Call-ID: fork@example.com
CSeq: 1 INVITE
Content-Length: 0

SIP/2.0 200 OK
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKf1
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>;tag=b1
Call-ID: fork@example.com
CSeq: 1 INVITE
Content-Length: 0

ACK sip:bob@one.example.com SIP/2.0
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKf2
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>;tag=b1
Call-ID: fork@example.com
CSeq: 1 ACK
Content-Length: 0

BYE sip:alice@alice.example.com SIP/2.0
Via: SIP/2.0/UDP one.example.com;branch=z9hG4bKf3
From: <sip:bob@example.com>;tag=b1
To: <sip:alice@example.com>;tag=a1
Call-ID: fork@example.com
CSeq: 5 BYE
Content-Length: 0

SIP/2.0 200 OK
Via: SIP/2.0/UDP one.example.com;branch=z9hG4bKf3
From: <sip:bob@example.com>;tag=b1
To: <sip:alice@example.com>;tag=a1
Call-ID: fork@example.com
CSeq: 5 BYE
Content-Length: 0

INFO sip:bob@one.example.com SIP/2.0
Via: SIP/2.0/UDP alice.example.com;branch=z9hG4bKf4
From: <sip:alice@example.com>;tag=a1
To: <sip:bob@example.com>;tag=b1
Call-ID: fork@example.com
CSeq: 2 INFO
Content-Length: 0

