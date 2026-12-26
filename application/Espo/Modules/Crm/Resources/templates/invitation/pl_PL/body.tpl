<p>Temat: {{name}}</p>
<p>Początek: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">Akceptuję</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">Być może</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">Odrzucam</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">Dołącz</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">Zobacz rekord</a></p>
{{/if}}
