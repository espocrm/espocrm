<p>Emne: {{name}}</p>
<p>Start: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">Acceptér</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">Måske</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">Afslå</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">Deltag</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">Vis post</a></p>
{{/if}}
