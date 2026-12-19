const smpp = require('smpp');
const redis = require('redis');
const { Pool } = require('pg');

const redisClient = redis.createClient({ url: process.env.REDIS_URL || 'redis://redis:6379' });
redisClient.connect().catch(console.error);

const pgPool = new Pool({
  host: process.env.DB_HOST || 'pg',
  port: process.env.DB_PORT || 5432,
  database: process.env.DB_DATABASE || 'zenix',
  user: process.env.DB_USERNAME || 'zenix',
  password: process.env.DB_PASSWORD || '',
});

const server = new smpp.Server({ port: parseInt(process.env.SMPP_PORT || 2775) });

// Bind handler: validate system_id/password against connections table
server.on('bind_transmitter', bindHandler);
server.on('bind_transceiver', bindHandler);
server.on('bind_receiver', bindHandler);

async function bindHandler(pdu, callback) {
  const result = await pgPool.query(
    "SELECT id, password FROM connections WHERE system_id = $1 AND kind = 'smpp_receive' AND enabled = true",
    [pdu.system_id]
  );

  if (result.rows.length === 0 || pdu.password !== result.rows[0].password) {
    return callback(new smpp.errors.ESME_RINVPASWD());
  }

  callback(null, { system_id: pdu.system_id });
}

// Receive SMS: deliver_sm → Redis stream
server.on('deliver_sm', async (pdu) => {
  try {
    await redisClient.xAdd('sms:inbound', '*', {
      msisdn: pdu.source_addr,
      message: pdu.short_message.toString(),
      operator_ref: pdu.sm_id || '',
      received_at: new Date().toISOString(),
    });
    pdu.response_type = 'deliver_sm_resp';
    pdu.command_status = 0;
  } catch (err) {
    console.error('Redis write error:', err);
    pdu.command_status = 0x00000008; // ESME_RSYSERR
  }
  return pdu;
});

// Graceful shutdown on SIGTERM
process.on('SIGTERM', async () => {
  console.log('SIGTERM received, draining connections...');
  server.close();
  await pgPool.end();
  await redisClient.quit();
  process.exit(0);
});

server.listen(parseInt(process.env.SMPP_PORT || 2775), () => {
  console.log(`SMPP daemon listening on port ${process.env.SMPP_PORT || 2775}`);
});

module.exports = { server, redisClient, pgPool };
