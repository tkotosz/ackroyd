# Proxies and tunnels

## Run one command

Use an environment’s outbound IP to test a service that restricts clients by address.
Put the program and its arguments after `--`.

```sh
ackroyd cloud:proxy:run -e staging -- curl -s https://api.ipify.org
```

Ackroyd sets `ALL_PROXY` for the program, closes the proxy afterwards and returns the
program’s exit code. Check that the program honors `ALL_PROXY`. Node’s built-in `fetch`
ignores it. A failed egress IP check produces a warning and leaves the proxy usable.

## Keep a connection open

```sh
ackroyd cloud:proxy:open -e staging
ackroyd cloud:tunnel:list
```

Copy the reported SOCKS address into the client. For example, if the port is 41080, use
`curl --proxy socks5h://127.0.0.1:41080 https://api.ipify.org`.
Opening the same proxy again reuses it.

## Open RabbitMQ

```sh
ackroyd cloud:rabbitmq:open -e staging --browser
```

Ackroyd checks the login and forwards the admin page to a free local port.
Use `--port` to keep the address stable. Only request `--show-login` in a private terminal.
It prints the username and password.

## Close a tunnel

Use the ID from `cloud:tunnel:list`. Replace the example ID below.
Use `--all` instead of the ID only when you intend to close every Ackroyd tunnel.

```sh
ackroyd cloud:tunnel:close 9e931ba5
```

An unknown ID exits with 8. A failure to close a selected tunnel exits with 7.

Scroll right to follow the steps. The solid blue line carries results and the dashed red
line leads to error handlers. Use `--steps` to see which steps ran.

```{container} pipeline
![ChooseTunnels selects the target before CloseTunnels runs. Missing selections, unknown IDs and tunnel failures follow different paths.](pictures/tunnels.png)
```

## Command reference

- [cloud:proxy:run](commands/cloud-proxy-run.md)
- [cloud:proxy:open](commands/cloud-proxy-open.md)
- [cloud:rabbitmq:open](commands/cloud-rabbitmq-open.md)
- [cloud:tunnel:list](commands/cloud-tunnel-list.md)
- [cloud:tunnel:close](commands/cloud-tunnel-close.md)
