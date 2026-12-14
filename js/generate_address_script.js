function generate_address(username, nickname, hostname, subject) {
  var atsign = "&#64;";
  var addr = username + atsign + hostname;
  var mailto = "mail" + "to:" + addr;

  if (subject) {
    mailto += "?subject=" + encodeURIComponent(subject);
  }

  document.write(
    "<" + "a" + " " + "href=\"" + mailto + "\">" +
    nickname +
    "<\/a>"
  );
}
