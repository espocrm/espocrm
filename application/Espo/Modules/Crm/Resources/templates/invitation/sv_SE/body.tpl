<p>Ämne: {{name}}</p>
<p>Start: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">Acceptera</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">Kanske</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">Avböj</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">Anslut</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">Visa post</a></p>
{{/if}}
