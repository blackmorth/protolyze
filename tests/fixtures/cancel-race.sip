INVITE sip:bob@example.com SIP/2.0
v: SIP/2.0/TCP alice.example.com;branch=z9hG4bKc1
f: <sip:alice@example.com>;tag=a1
t: <sip:bob@example.com>
i: cancel-race@example.com
CSeq: 10 INVITE
l: 0

SIP/2.0 180 Ringing
v: SIP/2.0/TCP alice.example.com;branch=z9hG4bKc1
f: <sip:alice@example.com>;tag=a1
t: <sip:bob@example.com>;tag=b1
i: cancel-race@example.com
CSeq: 10 INVITE
l: 0

CANCEL sip:bob@example.com SIP/2.0
v: SIP/2.0/TCP alice.example.com;branch=z9hG4bKc1
f: <sip:alice@example.com>;tag=a1
t: <sip:bob@example.com>
i: cancel-race@example.com
CSeq: 10 CANCEL
l: 0

SIP/2.0 200 OK
v: SIP/2.0/TCP alice.example.com;branch=z9hG4bKc1
f: <sip:alice@example.com>;tag=a1
t: <sip:bob@example.com>;tag=b1
i: cancel-race@example.com
CSeq: 10 CANCEL
l: 0

SIP/2.0 200 OK
v: SIP/2.0/TCP alice.example.com;branch=z9hG4bKc1
f: <sip:alice@example.com>;tag=a1
t: <sip:bob@example.com>;tag=b1
i: cancel-race@example.com
CSeq: 10 INVITE
l: 0

ACK sip:bob@bob.example.com SIP/2.0
v: SIP/2.0/TCP alice.example.com;branch=z9hG4bKc2
f: <sip:alice@example.com>;tag=a1
t: <sip:bob@example.com>;tag=b1
i: cancel-race@example.com
CSeq: 10 ACK
l: 0

BYE sip:bob@bob.example.com SIP/2.0
v: SIP/2.0/TCP alice.example.com;branch=z9hG4bKc3
f: <sip:alice@example.com>;tag=a1
t: <sip:bob@example.com>;tag=b1
i: cancel-race@example.com
CSeq: 11 BYE
l: 0

SIP/2.0 200 OK
v: SIP/2.0/TCP alice.example.com;branch=z9hG4bKc3
f: <sip:alice@example.com>;tag=a1
t: <sip:bob@example.com>;tag=b1
i: cancel-race@example.com
CSeq: 11 BYE
l: 0

