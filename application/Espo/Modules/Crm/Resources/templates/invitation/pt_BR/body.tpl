<p>Assunto: {{name}}</p>
<p>Início: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">Aceitar</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">Talvez</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">Recusar</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">Participar</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">Ver registro</a></p>
{{/if}}
