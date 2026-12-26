<p>Tárgy: {{name}}</p>
<p>Kezdés: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">Elfogadás</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">Feltételes</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">Elutasítás</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">Csatlakozás</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">Rekord megtekintése</a></p>
{{/if}}
