INVITE sip:bob@example.com SIP/2.0
Via: SIP/2.0/UDP alice.example.com:5060;branch=z9hG4bK74bf9
Max-Forwards: 70
From: Alice <sip:alice@example.com>;tag=9fxced76sl
To: Bob <sip:bob@example.com>
Call-ID: 3848276298220188511@alice.example.com
CSeq: 1 INVITE
Contact: <sip:alice@alice.example.com>
Content-Length: 0

SIP/2.0 200 OK
Via: SIP/2.0/UDP alice.example.com:5060;branch=z9hG4bK74bf9
From: Alice <sip:alice@example.com>;tag=9fxced76sl
To: Bob <sip:bob@example.com>;tag=8321234356
Call-ID: 3848276298220188511@alice.example.com
CSeq: 1 INVITE
Contact: <sip:bob@bob.example.com>
Content-Length: 0

