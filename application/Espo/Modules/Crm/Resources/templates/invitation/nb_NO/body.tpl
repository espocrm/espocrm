<p>Emne: {{name}}</p>
<p>Start: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">Godta</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">Kanskje</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">Avslå</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">Bli med</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">Vis oppføring</a></p>
{{/if}}
