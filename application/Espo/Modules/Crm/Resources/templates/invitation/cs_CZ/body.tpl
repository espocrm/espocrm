<p>Předmět: {{name}}</p>
<p>Začátek: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">Přijmout</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">Nezávazně</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">Odmítnout</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">Připojit se</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">Zobrazit záznam</a></p>
{{/if}}
