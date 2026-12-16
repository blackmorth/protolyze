INVITE sip:bob@example.com SIP/2.0
Via: SIP/2.0/UDP alice.example.com:5060;branch=z9hG4bK74bf9
Max-Forwards: 70
From: Alice <sip:alice@example.com>;tag=9fxced76sl
To: Bob <sip:bob@example.com>
Call-ID: 3848276298220188511@alice.example.com
CSeq: 1 INVITE
Contact: <sip:alice@alice.example.com>
Content-Length: 0

SIP/2.0 100 Trying
Via: SIP/2.0/UDP alice.example.com:5060;branch=z9hG4bK74bf9
From: Alice <sip:alice@example.com>;tag=9fxced76sl
To: Bob <sip:bob@example.com>
Call-ID: 3848276298220188511@alice.example.com
CSeq: 1 INVITE
Content-Length: 0

SIP/2.0 180 Ringing
Via: SIP/2.0/UDP alice.example.com:5060;branch=z9hG4bK74bf9
From: Alice <sip:alice@example.com>;tag=9fxced76sl
To: Bob <sip:bob@example.com>;tag=8321234356
Call-ID: 3848276298220188511@alice.example.com
CSeq: 1 INVITE
Contact: <sip:bob@bob.example.com>
Content-Length: 0

SIP/2.0 200 OK
Via: SIP/2.0/UDP alice.example.com:5060;branch=z9hG4bK74bf9
From: Alice <sip:alice@example.com>;tag=9fxced76sl
To: Bob <sip:bob@example.com>;tag=8321234356
Call-ID: 3848276298220188511@alice.example.com
CSeq: 1 INVITE
Contact: <sip:bob@bob.example.com>
Content-Length: 0

ACK sip:bob@bob.example.com SIP/2.0
Via: SIP/2.0/UDP alice.example.com:5060;branch=z9hG4bK74bd5
Max-Forwards: 70
From: Alice <sip:alice@example.com>;tag=9fxced76sl
To: Bob <sip:bob@example.com>;tag=8321234356
Call-ID: 3848276298220188511@alice.example.com
CSeq: 1 ACK
Content-Length: 0

BYE sip:alice@alice.example.com SIP/2.0
Via: SIP/2.0/UDP bob.example.com:5060;branch=z9hG4bKnashds7
Max-Forwards: 70
From: Bob <sip:bob@example.com>;tag=8321234356
To: Alice <sip:alice@example.com>;tag=9fxced76sl
Call-ID: 3848276298220188511@alice.example.com
CSeq: 1 BYE
Content-Length: 0

SIP/2.0 200 OK
Via: SIP/2.0/UDP bob.example.com:5060;branch=z9hG4bKnashds7
From: Bob <sip:bob@example.com>;tag=8321234356
To: Alice <sip:alice@example.com>;tag=9fxced76sl
Call-ID: 3848276298220188511@alice.example.com
CSeq: 1 BYE
Content-Length: 0

