const assert = require('node:assert/strict');

async function main() {
  let domReadyHandler = null;
  let fetchCalls = 0;
  let intervalCalls = 0;

  global.window = {
    APP_SESSION_ROLE: 'customer',
    APP_BASE_URL: 'http://localhost/jc',
  };
  global.document = {
    addEventListener(event, handler) {
      if (event === 'DOMContentLoaded') {
        domReadyHandler = handler;
      }
    },
    querySelectorAll() {
      return [];
    },
  };
  global.fetch = async () => {
    fetchCalls += 1;
    return {
      ok: true,
      async json() {
        return {
          isOwner: false,
          hasAssignedRoles: false,
          permissions: [],
        };
      },
    };
  };
  global.setInterval = () => {
    intervalCalls += 1;
    return 1;
  };
  global.clearInterval = () => {};

  require('../assets/js/rbac-client.js');

  assert.equal(typeof domReadyHandler, 'function', 'RBAC client should register a DOMContentLoaded handler');

  await domReadyHandler();
  await new Promise((resolve) => setImmediate(resolve));

  assert.equal(fetchCalls, 0, 'Customer sessions must not fetch RBAC state');
  assert.equal(intervalCalls, 0, 'Customer sessions must not start RBAC polling');

  console.log('RBAC customer guard regression test passed.');
}

main().catch((error) => {
  console.error(error.message || error);
  process.exit(1);
});
