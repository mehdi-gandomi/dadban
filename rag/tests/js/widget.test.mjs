import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const blade = name => readFileSync(new URL('../../resources/views/'+name+'.blade.php',import.meta.url),'utf8');

test('launcher ignores foreign messages and emits one open and close per transition', () => {
    const posted=[];
    const frame = {hidden:true, contentWindow:{postMessage(data,origin) {posted.push({data,origin});}}};
    const button = {focus() {}};
    const root = {querySelector: tag => tag === 'iframe' ? frame : button};
    let receive;
    const browser = {URL, EventTarget, Event, window:{},
        addEventListener: (_, handler) => {receive=handler;},
        document:{
            currentScript:{src:'https://example.test/embed/1/widget.js'},
            getElementById:()=>null,
            createElement:()=>({attachShadow:()=>root}),
            body:{append() {}},
        },
    };
    vm.runInNewContext(blade('embed'),browser);
    const api = browser.window.Dadban;
    const events=[];
    const off = api.on('open',()=>events.push('open'));
    api.on('close',()=>events.push('close'));
    api.open();
    api.open();
    receive({source:frame.contentWindow,origin:'https://other.test',data:'dadban:close'});
    receive({source:{},origin:'https://example.test',data:'dadban:close'});
    assert.equal(frame.hidden,false);
    receive({source:frame.contentWindow,origin:'https://example.test',data:'dadban:close'});
    assert.equal(frame.hidden,true);
    off();
    api.toggle();
    assert.deepEqual(events,['open','close']);
    const ticket='t'.repeat(64);
    api.identify(ticket);
    receive({source:frame.contentWindow,origin:'https://other.test',data:'dadban:ready'});
    assert.equal(posted.length,0);
    receive({source:frame.contentWindow,origin:'https://example.test',data:'dadban:ready'});
    assert.equal(posted.at(-1).data.ticket,ticket);
    assert.equal(posted.at(-1).origin,'https://example.test');
    api.close();
    api.open();
    assert.equal(posted.filter(row=>row.data.ticket).length,1);
    api.logout();
    assert.equal(posted.at(-1).data.type,'dadban:logout');
    const nextTicket='b'.repeat(64);
    api.identify(nextTicket);
    assert.equal(posted.at(-1).data.type,'dadban:logout');
    receive({source:frame.contentWindow,origin:'https://example.test',data:'dadban:ready'});
    assert.equal(posted.at(-1).data.ticket,nextTicket);
});

test('fast answer during first history load never replaces the visitor message', async () => {
    const view = blade('widget');
    const sync = view.slice(view.indexOf('async function refresh()'),view.indexOf('async function submit'));
    const update = view.slice(view.indexOf('update:event=>{')+'update:'.length,view.lastIndexOf('</script>')).trim().slice(0,-1);
    const chat = {id:'one',state:'bot'};
    const first = {id:1,role:'user'};
    const last = {id:2,role:'bot'};
    const data = {chat,threads:[chat],messages:[first,last]};
    const context = {chat:chat.id,version:1,current:{chat:null,messages:[],threads:[]},fresh:false,
        api:async()=>data, draw(value){context.current=value;}};
    const receive = vm.runInNewContext(sync+'('+update+')',context);
    receive({chat,messages:[last]});
    await new Promise(resolve=>setImmediate(resolve));
    assert.deepEqual(context.current.messages,[first,last]);
    receive({chat,messages:[last]});
    assert.equal(context.current.messages.length,2);
    context.api = async()=>({...data,messages:[first]});
    await context.refresh();
    assert.deepEqual(context.current.messages,[first,last]);
});
