/*
 * Simple API smoke tests for Pavtibook backend
 * Usage:
 *   node tests/api_test.js [--base http://localhost:8000/api] [--user demo@example.com --pass secret]
 * Environment variables supported: BASE_URL, TEST_USER, TEST_PASS, TOKEN
 */

const args = require('minimist')(process.argv.slice(2));
const fetch = global.fetch || require('node-fetch');

const BASE = args.base || process.env.BASE_URL || 'http://localhost:8000/api';
const TEST_USER = args.user || process.env.TEST_USER || process.env.TEST_USERNAME;
const TEST_PASS = args.pass || process.env.TEST_PASS || process.env.TEST_PASSWORD;
let TOKEN = args.token || process.env.TOKEN || null;

async function http(path, opts = {}) {
    const headers = opts.headers || {};
    headers['Content-Type'] = headers['Content-Type'] || 'application/json';
    if (TOKEN) headers['Authorization'] = 'Bearer ' + TOKEN;
    const res = await fetch(BASE + path, { ...opts, headers });
    const body = await res.text();
    let json = null;
    try { json = JSON.parse(body); } catch (e) { json = body; }
    return { status: res.status, body: json, raw: body };
}

async function loginIfNeeded() {
    if (TOKEN) return;
    if (!TEST_USER || !TEST_PASS) return;
    console.log('Attempting login with provided credentials...');
    const r = await http('/auth/login', { method: 'POST', body: JSON.stringify({ username: TEST_USER, password: TEST_PASS }) });
    if (r.status === 200 && r.body && r.body.data && r.body.data.token) {
        TOKEN = r.body.data.token;
        console.log('Login success, token acquired');
    } else {
        console.warn('Login failed; some tests requiring auth may fail', r.status, r.body);
    }
}

async function run() {
    console.log('Base URL:', BASE);
    await loginIfNeeded();

    // 1) GET /auth/check-admin
    console.log('\n1) GET /auth/check-admin');
    console.log(await http('/auth/check-admin'));

    // 2) GET /invoice (requires auth)
    console.log('\n2) GET /invoice');
    console.log(await http('/invoice'));

    // 3) Run extended CRUD smoke tests (items, customers, quotations, transactions, ewaybills)
    console.log('\n3) Running extended CRUD tests (items, customers, quotations, transactions, ewaybills)');
    await testItems();
    await testCustomers();
    await testQuotations();
    await testTransactions();
    await testEwaybills();

    // 4) POST /invoice create with one item (no item_id) (re-test invoice creation)
    console.log('\n4) POST /invoice - create with inline item (item_id omitted)');
    const payload = {
        invoice_date: new Date().toISOString().slice(0, 10),
        customer_id: 1,
        notes: 'API test invoice',
        items: [
            { item_name: 'Test Item 1', quantity: 2, unit_price: 100, cgst_percentage: 9, sgst_percentage: 9, igst_percentage: 0 }
        ]
    };
    const createResp = await http('/invoice', { method: 'POST', body: JSON.stringify(payload) });
    console.log(createResp);

    if (createResp.status === 201 && createResp.body && createResp.body.data && createResp.body.data.invoice_id) {
        const id = createResp.body.data.invoice_id;
        console.log('\n5) GET /invoice/' + id);
        console.log(await http('/invoice/' + id));
    } else {
        console.warn('Invoice creation failed; review response above');
    }

    // 6) Test PUT /auth/profile if token
    console.log('\n6) PUT /auth/profile (if authenticated)');
    if (TOKEN) {
        const profileResp = await http('/auth/profile', { method: 'PUT', body: JSON.stringify({ first_name: 'API', last_name: 'Tester', email: 'apitest@example.com', mobile: '9999999999' }) });
        console.log(profileResp);
    } else {
        console.log('Skipping profile update test (no token)');
    }

    // Helper test functions
    async function testItems() {
        console.log('\n-- Items CRUD');

        // Create item
        const itemPayload = { item_name: 'SmokeTest Item', unit_price: 123.45, purchase_price: 100 };
        const created = await http('/item', { method: 'POST', body: JSON.stringify(itemPayload) });
        console.log('Create item:', created);
        if (created.status !== 201 || !created.body || !created.body.data || !created.body.data.id) {
            console.warn('Item creation failed or returned unexpected body');
            return;
        }
        const itemId = created.body.data.id || created.body.data.item_id || created.body.data.id;

        // Get item
        console.log('Get item:', await http('/item/' + itemId));

        // Update item
        console.log('Update item:', await http('/item/' + itemId, { method: 'PUT', body: JSON.stringify({ item_name: 'Smoke Item Updated' }) }));

        // Delete item
        console.log('Delete item:', await http('/item/' + itemId, { method: 'DELETE' }));
    }

    async function testCustomers() {
        console.log('\n-- Customers CRUD');

        // Create customer
        const custPayload = { customer_name: 'SmokeTest Customer', email: 'smoke@example.com', mobile_primary: '9999999999' };
        const created = await http('/customer', { method: 'POST', body: JSON.stringify(custPayload) });
        console.log('Create customer:', created);
        if (created.status !== 201 || !created.body || !created.body.data || !created.body.data.id) {
            console.warn('Customer creation failed or returned unexpected body');
            return;
        }
        const custId = created.body.data.id;

        // Get customer
        console.log('Get customer:', await http('/customer/' + custId));

        // Update customer
        console.log('Update customer:', await http('/customer/' + custId, { method: 'PUT', body: JSON.stringify({ customer_name: 'Smoke Customer Updated' }) }));

        // Delete customer
        console.log('Delete customer:', await http('/customer/' + custId, { method: 'DELETE' }));
    }

    async function testQuotations() {
        console.log('\n-- Quotations');

        // Ensure there's a customer to attach to quotation; create one if necessary
        const custPayload = { customer_name: 'Quote Customer', email: 'quote@example.com' };
        const createdCust = await http('/customer', { method: 'POST', body: JSON.stringify(custPayload) });
        if (createdCust.status !== 201 || !createdCust.body || !createdCust.body.data || !createdCust.body.data.id) {
            console.warn('Quote customer creation failed; aborting quotation test');
            return;
        }
        const custId = createdCust.body.data.id;

        // Create quotation
        const qPayload = { quotation_date: new Date().toISOString().slice(0, 10), customer_id: custId };
        const createdQ = await http('/quotation', { method: 'POST', body: JSON.stringify(qPayload) });
        console.log('Create quotation:', createdQ);
        if (createdQ.status !== 201 || !createdQ.body || !createdQ.body.data || !createdQ.body.data.quotation_id) {
            console.warn('Quotation creation failed or returned unexpected body');
            return;
        }
        const qId = createdQ.body.data.quotation_id;

        // Add item to quotation
        const itemPayload = { item_name: 'Quote Item', quantity: 1, unit_price: 200, cgst_percentage: 9, sgst_percentage: 9, igst_percentage: 0 };
        const addItemResp = await http('/quotation/' + qId + '/item', { method: 'POST', body: JSON.stringify(itemPayload) });
        console.log('Add item to quotation:', addItemResp);
        if (addItemResp.status !== 201) {
            console.warn('Failed to add item to quotation');
            return;
        }

        // Get quotation
        const getQ = await http('/quotation/' + qId);
        console.log('Get quotation:', getQ);
        if (getQ.status !== 200 || !getQ.body) {
            console.warn('Failed to retrieve created quotation');
            return;
        }
    }

    // Transactions tests
    async function testTransactions() {
        console.log('\n-- Transactions');

        // Create a customer to associate with a transaction
        const custPayload = { customer_name: 'Txn Customer', email: 'txn@example.com', mobile_primary: '9999990000' };
        const createdCust = await http('/customer', { method: 'POST', body: JSON.stringify(custPayload) });
        if (createdCust.status !== 201 || !createdCust.body || !createdCust.body.data || !createdCust.body.data.id) {
            console.warn('Transaction customer creation failed; aborting transaction test');
            return;
        }
        const custId = createdCust.body.data.id;

        // Record a transaction
        const txnPayload = { transaction_date: new Date().toISOString().slice(0, 10), transaction_type: 'Invoice', amount: 500, customer_id: custId };
        const txnCreated = await http('/transaction', { method: 'POST', body: JSON.stringify(txnPayload) });
        console.log('Create transaction:', txnCreated);
        if (txnCreated.status !== 201 || !txnCreated.body || !txnCreated.body.data || !txnCreated.body.data.id) {
            console.warn('Transaction creation failed or returned unexpected body');
            return;
        }
        const txnId = txnCreated.body.data.id;

        // Get transaction
        console.log('Get transaction:', await http('/transaction/' + txnId));

        // Get transactions for customer
        console.log('Get transactions for customer:', await http('/transaction/customer/' + custId));
    }

    // E-Way bill tests
    async function testEwaybills() {
        console.log('\n-- E-Way Bills');

        // Create a customer and invoice to attach e-way bill
        const custPayload = { customer_name: 'Eway Customer', email: 'eway@example.com' };
        const createdCust = await http('/customer', { method: 'POST', body: JSON.stringify(custPayload) });
        if (createdCust.status !== 201 || !createdCust.body || !createdCust.body.data || !createdCust.body.data.id) {
            console.warn('Eway customer creation failed; aborting eway test');
            return;
        }
        const custId = createdCust.body.data.id;

        // Create an invoice (needed for eway creation)
        const invoicePayload = {
            invoice_date: new Date().toISOString().slice(0, 10),
            customer_id: custId,
            items: [{ item_name: 'Eway Item', quantity: 1, unit_price: 100, cgst_percentage: 9, sgst_percentage: 9, igst_percentage: 0 }]
        };
        const createdInv = await http('/invoice', { method: 'POST', body: JSON.stringify(invoicePayload) });
        console.log('Create invoice for eway:', createdInv);
        if (createdInv.status !== 201 || !createdInv.body || !createdInv.body.data || !createdInv.body.data.invoice_id) {
            console.warn('Invoice creation for eway failed; aborting eway test');
            return;
        }
        const invId = createdInv.body.data.invoice_id;

        // Create e-way bill from invoice
        const ewayResp = await http('/ewaybill/create', { method: 'POST', body: JSON.stringify({ invoice_id: invId }) });
        console.log('Create eway:', ewayResp);
        if (ewayResp.status !== 201 || !ewayResp.body || !ewayResp.body.data || !ewayResp.body.data.id) {
            console.warn('Eway creation failed');
            return;
        }
        const eId = ewayResp.body.data.id;

        // Get eway by id
        console.log('Get eway:', await http('/ewaybill/' + eId));

        // Get eway by invoice
        console.log('Get eway by invoice:', await http('/ewaybill/invoice/' + invId));

        // Update status
        console.log('Update eway status:', await http('/ewaybill/' + eId + '/status', { method: 'PUT', body: JSON.stringify({ status: 'Printed' }) }));
    }

    console.log('\nAPI smoke tests completed');
}

run().catch(e => { console.error('Test script error', e); process.exit(2); });
