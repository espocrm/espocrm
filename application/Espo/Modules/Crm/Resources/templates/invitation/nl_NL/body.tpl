<p>Onderwerp: {{name}}</p>
<p>Begin: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">Accepteren</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">Misschien</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">Weigeren</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">Deelnemen</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">Record bekijken</a></p>
{{/if}}
