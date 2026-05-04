const { Client, LocalAuth } = require('whatsapp-web.js');
const qrcode = require('qrcode-terminal');
const express = require('express');
const bodyParser = require('body-parser');

const app = express();
const port = 3000;

app.use(bodyParser.json());
app.use(bodyParser.urlencoded({ extended: true }));

const client = new Client({
    authStrategy: new LocalAuth()
});

client.on('qr', (qr) => {
    qrcode.generate(qr, { small: true });
    console.log('SCAN QR CODE INI DENGAN WA ANDA SEKARANG!');
});

client.on('ready', () => {
    console.log('Client WhatsApp Siap!');
});

client.initialize();

app.post('/kirim-pesan', (req, res) => {
    const number = req.body.number;
    const message = req.body.message;

    const chatId = number + "@c.us";

    client.sendMessage(chatId, message).then(response => {
        res.status(200).json({ status: 'sukses', response: response });
    }).catch(err => {
        res.status(500).json({ status: 'gagal', error: err });
    });
});

app.listen(port, () => {
    console.log(`Server WA berjalan di https://localhost:${port}`);
});
