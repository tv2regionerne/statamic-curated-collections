const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');
const { test } = require('node:test');
const vm = require('node:vm');

const source = readFileSync(resolve(__dirname, '../../resources/js/components/curated-collections/ViewLookup.vue'), 'utf8');
const script = source.match(/<script>([\s\S]*?)<\/script>/)[1]
    .replace(/^import .*;$/gm, '')
    .replace('export default', 'module.exports =');
const sandbox = {
    module: { exports: {} },
    Listing: {},
    ViewTable: {},
    DropZone: {},
    cp_url: path => `/cp/${path}`,
    __: message => message,
};
vm.runInNewContext(script, sandbox);
const component = sandbox.module.exports;

function context(post) {
    return {
        requestUrl: component.computed.requestUrl(),
        configParameter: 'encoded-config',
        collections: ['articles'],
        exclusions: Array.from({ length: 2000 }, (_, i) => `entry-${i}`),
        parameters: { search: 'news', page: 2, filters: 'encoded-filters' },
        $axios: {
            post,
            CancelToken: { source: () => ({ token: 'cancel-token' }) },
            isCancel: error => error.cancelled,
        },
        afterRequestCompleted() {},
    };
}

test('sends exclusions as a POST body, not URL parameters, and updates the listing', async () => {
    const response = { data: { data: [{ id: 'available-entry' }], meta: { columns: [], activeFilterBadges: {}, total: 1 } } };
    let request;
    const state = context(async (...args) => {
        request = args;
        return response;
    });
    let cancelled = false;
    state.source = { cancel: () => { cancelled = true; } };
    await component.methods.request.call(state);

    const [url, body, options] = request;
    assert.equal(url, '/cp/curated-collections/api/lookup');
    assert.equal(body.exclusions, state.exclusions);
    assert.equal(body.config, state.configParameter);
    assert.equal(body.collections, state.collections);
    assert.equal(options.params, state.parameters);
    assert.equal(options.params.exclusions, undefined);
    assert.equal(options.cancelToken, 'cancel-token');
    assert.equal(cancelled, true);
    assert.equal(state.items[0].id, 'available-entry');
    assert.equal(state.meta, response.data.meta);
    assert.equal(state.loading, false);
    assert.equal(state.initializing, false);
});

test('cancelled requests do not clear the loading state for a newer request', async () => {
    const state = context(async () => { throw { cancelled: true }; });
    await component.methods.request.call(state);
    assert.equal(state.loading, true);
});

test('retries the first page when the current page becomes empty', async () => {
    const state = context(async () => ({ data: { data: [], meta: {} } }));
    state.shouldRequestFirstPage = true;
    let retried = false;
    state.request = () => { retried = true; };
    await component.methods.request.call(state);
    assert.equal(retried, true);
});
