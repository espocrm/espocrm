<p>Aihe: {{name}}</p>
<p>Alkaa: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">Hyväksy</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">Hyväksy alustavasti</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">Hylkää</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">Liity</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">Näytä tietue</a></p>
{{/if}}
