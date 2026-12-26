<p>Tema: {{name}}</p>
<p>Pradžia: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">Priimti</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">Galbūt</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">Atmesti</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">Prisijungti</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">Peržiūrėti įrašą</a></p>
{{/if}}
