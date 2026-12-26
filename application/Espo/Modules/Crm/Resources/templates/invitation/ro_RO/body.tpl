<p>Subiect: {{name}}</p>
<p>Început: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">Accept</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">Poate</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">Refuz</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">Participă</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">Vezi înregistrarea</a></p>
{{/if}}
