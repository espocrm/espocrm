<p>Teema: {{name}}</p>
<p>Algus: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">Osalen</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">Võib-olla osalen</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">Ei osale</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">Liitu</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">Vaata kirjet</a></p>
{{/if}}
