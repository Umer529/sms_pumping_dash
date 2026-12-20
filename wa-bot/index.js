// WhatsApp bot daemon. Holds one linked-device session (Baileys) and relays:
//  - every few seconds POST /api/internal/wa/sync: report state, pick up the
//    admin's pair / logout requests (acked on the next sync)
//  - each incoming text POST /api/internal/wa/message, send back the reply
// All bot logic lives in Laravel (App\Services\WhatsappBot).
import makeWASocket, { Browsers, DisconnectReason, fetchLatestBaileysVersion, useMultiFileAuthState } from '@whiskeysockets/baileys';
import { existsSync, rmSync } from 'node:fs';
import pino from 'pino';

const LARAVEL = (process.env.LARAVEL_URL || 'http://nginx').replace(/\/$/, '');
const SECRET = process.env.WA_BOT_SECRET || '';
const AUTH = process.env.WA_AUTH_DIR || '/data/session'; // a subfolder: the volume root itself cannot be removed
const logger = pino({ level: process.env.LOG_LEVEL || 'warn' });

if (SECRET.length < 16) {
  console.error('WA_BOT_SECRET must be set (16+ chars, same value as in the app .env)');
  process.exit(1);
}

const live = { status: 'closed', me: null, code: null, error: null, started_at: new Date().toISOString() };
const acks = { ack_pair: null, ack_reset: null };
let sock = null;
let gen = 0; // bumps on every new socket, so a stale socket's close event is ignored
let busy = false;

async function laravel(path, body) {
  const res = await fetch(`${LARAVEL}/api/internal/wa/${path}`, {
    method: 'POST',
    headers: { 'content-type': 'application/json', accept: 'application/json', 'x-bot-secret': SECRET },
    body: JSON.stringify(body),
    signal: AbortSignal.timeout(15000),
  });
  if (!res.ok) throw new Error(`${path}: HTTP ${res.status}`);
  return res.json();
}

async function start() {
  const my = ++gen;
  const { state, saveCreds } = await useMultiFileAuthState(AUTH);
  const { version } = await fetchLatestBaileysVersion().catch(() => ({}));

  sock = makeWASocket({ auth: state, version, logger, browser: Browsers.ubuntu('Chrome'), markOnlineOnConnect: false });
  live.status = 'connecting';

  sock.ev.on('creds.update', saveCreds);

  sock.ev.on('connection.update', ({ connection, lastDisconnect }) => {
    if (my !== gen) return;
    if (connection === 'open') {
      Object.assign(live, { status: 'open', code: null, error: null, me: (sock.user?.id || '').split(/[:@]/)[0] || null });
    }
    if (connection === 'close') {
      const reason = lastDisconnect?.error?.output?.statusCode;
      live.error = lastDisconnect?.error?.message || null;
      live.code = null;
      sock = null;
      if (reason === DisconnectReason.loggedOut) {
        wipe();
        Object.assign(live, { status: 'logged_out', me: null });
      } else if (state.creds.registered) {
        live.status = 'connecting';
        setTimeout(() => my === gen && start().catch(fail), 5000);
      } else {
        live.status = 'closed'; // an unpaired socket timed out: wait for the next pair request
      }
    }
  });

  sock.ev.on('messages.upsert', ({ messages, type }) => {
    if (type !== 'notify') return;
    for (const m of messages) onMessage(m).catch((e) => logger.error(e, 'message relay failed'));
  });

  return sock;
}

async function onMessage(m) {
  const jid = m.key?.remoteJid || '';
  if (m.key.fromMe || !/@(s\.whatsapp\.net|lid)$/.test(jid)) return; // no groups, broadcasts or own messages
  const text = m.message?.conversation || m.message?.extendedTextMessage?.text;
  if (!text) return;

  // Newer accounts address chats by LID; the phone number is in remoteJidAlt or the LID map.
  let pn = jid.endsWith('@s.whatsapp.net') ? jid : m.key.remoteJidAlt;
  if (!pn && sock?.signalRepository?.lidMapping) pn = await sock.signalRepository.lidMapping.getPNForLID(jid);
  const phone = (pn || '').split(/[:@]/)[0];
  if (!phone) return;

  const { reply } = await laravel('message', { phone, text: text.slice(0, 2000) });
  if (reply && sock) await sock.sendMessage(jid, { text: reply });
}

function wipe() {
  rmSync(AUTH, { recursive: true, force: true });
}

async function pair(phone) {
  if (sock && live.status === 'open') throw new Error('already linked: log out first');
  gen++; // silence the old socket's close handler
  sock?.end(undefined);
  wipe(); // a pairing always starts from a clean session
  const s = await start();
  await s.waitForSocketOpen();
  live.code = await s.requestPairingCode(phone);
  live.status = 'pairing';
  live.error = null;
}

async function logout() {
  const s = sock;
  gen++; // silence this socket's close handler
  sock = null;
  if (s) await s.logout().catch(() => s.end(undefined));
  wipe();
  Object.assign(live, { status: 'logged_out', me: null, code: null, error: null });
}

async function tick() {
  if (busy) return;
  busy = true;
  try {
    const want = await laravel('sync', { ...live, ...acks });
    acks.ack_pair = acks.ack_reset = null;

    if (want.reset) {
      await logout();
      acks.ack_reset = want.reset;
    } else if (want.pair?.stamp) {
      await pair(want.pair.phone).catch((e) => { live.error = e.message; });
      acks.ack_pair = want.pair.stamp;
    }
  } catch (e) {
    logger.warn(e.message);
  } finally {
    busy = false;
  }
}

function fail(e) {
  live.error = e.message;
  logger.error(e);
}

// Resume a linked session after a restart; an unpaired one waits for the admin.
if (existsSync(`${AUTH}/creds.json`)) start().catch(fail);
setInterval(tick, 3000);
tick();

for (const sig of ['SIGTERM', 'SIGINT']) {
  process.on(sig, () => {
    sock?.end(undefined);
    process.exit(0);
  });
}
