const assert = require('node:assert/strict');

function createFakeElement(tagName, attrs = {}) {
  const node = {
    tagName: String(tagName || 'div').toUpperCase(),
    attrs: { ...attrs },
    style: { display: '' },
    dataset: {},
    classList: {
      _set: new Set(),
      add(v) { this._set.add(v); },
      remove(v) { this._set.delete(v); },
      contains(v) { return this._set.has(v); },
    },
    children: [],
    parentNode: null,
    getAttribute(name) { return this.attrs[name] ?? null; },
    setAttribute(name, value) { this.attrs[name] = String(value); },
    removeAttribute(name) { delete this.attrs[name]; },
    insertAdjacentElement(_pos, el) {
      el.parentNode = this.parentNode;
      if (this.parentNode) {
        this.parentNode.children.push(el);
      }
    },
    addEventListener() {},
    removeEventListener() {},
  };
  return node;
}

async function main() {
  let domReadyHandler = null;

  const host = { children: [] };
  const gatedBtn = createFakeElement('button', {
    'data-permission': 'crm.manage',
    'data-permission-mode': 'replace',
    'data-permission-message': 'You can view CRM, but you need Manage access to modify leads.',
  });
  gatedBtn.parentNode = host;

  global.window = {
    APP_SESSION_ROLE: 'staff',
    APP_BASE_URL: 'http://localhost/jc',
  };

  global.document = {
    head: { appendChild() {} },
    getElementById() { return null; },
    createElement(tag) {
      return createFakeElement(tag, {});
    },
    querySelectorAll(selector) {
      if (selector.includes('[data-permission]')) {
        return [gatedBtn];
      }
      return [];
    },
    addEventListener(event, handler) {
      if (event === 'DOMContentLoaded') {
        domReadyHandler = handler;
      }
    },
  };

  global.fetch = async () => ({
    ok: true,
    async json() {
      return {
        isOwner: false,
        isRbacActive: true,
        permissions: ['crm.view'],
      };
    },
  });

  global.setInterval = () => 1;
  global.clearInterval = () => {};

  require('../assets/js/rbac-client.js');

  assert.equal(typeof domReadyHandler, 'function', 'RBAC client should register a DOMContentLoaded handler');

  await domReadyHandler();
  await new Promise((resolve) => setImmediate(resolve));

  assert.equal(gatedBtn.style.display, 'none', 'Blocked replace-mode control must be hidden');
  const helperExists = host.children.some((el) => {
    return (el.textContent || '').includes('need Manage access');
  });
  assert.equal(helperExists, true, 'Blocked replace-mode control must render warning helper text');

  console.log('RBAC replace-mode client test passed.');
}

main().catch((error) => {
  console.error(error.message || error);
  process.exit(1);
});
